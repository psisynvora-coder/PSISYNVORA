import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('owner', 'owner01', 'Owner@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/heading_Dashboard_Owner'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/section_Penawaran_Pertama'))
WebUI.scrollToElement(findTestObject('Object Repository/Page_Owner_Dashboard/tabel_Ketersediaan_Kelas'), 5)
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/tabel_Ketersediaan_Kelas'))
WebUI.closeBrowser()
