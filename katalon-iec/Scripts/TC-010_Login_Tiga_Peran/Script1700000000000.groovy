import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.verifyMatch(WebUI.getUrl(), '.*/siswa/dashboard.*', true)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/heading_Sapaan_Siswa'))
Helper.logout()

Helper.login('admin', 'admin01', 'Admin@123')
WebUI.verifyMatch(WebUI.getUrl(), '.*/admin/dashboard.*', true)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Dashboard/heading_Dashboard_Admin'))
Helper.logout()

Helper.login('owner', 'owner01', 'Owner@123')
WebUI.verifyMatch(WebUI.getUrl(), '.*/owner/dashboard.*', true)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/heading_Dashboard_Owner'))
Helper.logout()
WebUI.closeBrowser()
