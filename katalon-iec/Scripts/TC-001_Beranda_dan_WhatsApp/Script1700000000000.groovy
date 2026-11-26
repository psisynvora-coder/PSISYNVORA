import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Beranda/heading_Hero'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Beranda/a_Daftar_Masuk'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Beranda/a_Chat_WhatsApp'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Beranda/btn_WA_Mengambang'))
WebUI.click(findTestObject('Object Repository/Page_Beranda/a_Daftar_Masuk'))
WebUI.waitForPageLoad(10)
WebUI.verifyMatch(WebUI.getUrl(), '.*/pendaftaran.*', true)
WebUI.closeBrowser()
